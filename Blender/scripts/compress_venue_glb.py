"""Tạo bản .glb.gz cho web từ GLB của sảnh cưới.

Làm tròn số thực của dữ liệu đỉnh ở mức mắt không phân biệt được (giữ nguyên
định dạng float32 glTF, trình xem không cần thêm bộ giải mã) để gzip nén tốt.
Chạy lại mỗi khi thay GLB:  python Blender/scripts/compress_venue_glb.py <file.glb> ...
"""

import array
import gzip
import json
import struct
import sys

# Bước làm tròn là luỹ thừa của 2 để các bit thấp của mantissa về 0.
STEPS = {
    "POSITION": 1 / 1024,  # ~1 mm
    "NORMAL": 1 / 128,
    "TEXCOORD_0": 1 / 4096,
    "WEIGHTS_0": 1 / 1024,
}
ROTATION_STEP = 1 / 8192  # góc xoay của hoạt ảnh, khoảng 0,014 độ
COMPONENTS = {"SCALAR": 1, "VEC2": 2, "VEC3": 3, "VEC4": 4}
FLOAT = 5126


def snap(path: str, gltf: dict, binary: bytearray, accessor: dict, step: float) -> None:
    view = gltf["bufferViews"][accessor["bufferView"]]
    if view.get("byteStride"):
        raise SystemExit(f"{path}: chưa hỗ trợ bufferView có byteStride")
    start = view.get("byteOffset", 0) + accessor.get("byteOffset", 0)
    end = start + accessor["count"] * COMPONENTS[accessor["type"]] * 4
    values = array.array("f", bytes(binary[start:end]))
    binary[start:end] = array.array("f", [round(v / step) * step for v in values]).tobytes()
    for bound in ("min", "max"):
        if bound in accessor:
            accessor[bound] = [round(v / step) * step for v in accessor[bound]]


def compress(path: str) -> None:
    data = open(path, "rb").read()
    json_length = struct.unpack_from("<I", data, 12)[0]
    gltf = json.loads(data[20 : 20 + json_length])
    bin_start = 20 + json_length + 8
    binary = bytearray(data[bin_start : bin_start + struct.unpack_from("<I", data, 20 + json_length)[0]])

    done = set()
    for mesh in gltf.get("meshes", []):
        for primitive in mesh["primitives"]:
            for name, index in primitive["attributes"].items():
                accessor = gltf["accessors"][index]
                if name in STEPS and index not in done and accessor["componentType"] == FLOAT:
                    done.add(index)
                    snap(path, gltf, binary, accessor, STEPS[name])
    for animation in gltf.get("animations", []):
        for channel in animation["channels"]:
            index = animation["samplers"][channel["sampler"]]["output"]
            accessor = gltf["accessors"][index]
            if channel["target"]["path"] == "rotation" and index not in done and accessor["componentType"] == FLOAT:
                done.add(index)
                snap(path, gltf, binary, accessor, ROTATION_STEP)

    text = json.dumps(gltf, separators=(",", ":"), ensure_ascii=False).encode("utf-8")
    text += b" " * (-len(text) % 4)
    total = 12 + 8 + len(text) + 8 + len(binary)
    output = b"".join(
        [
            struct.pack("<4sII", b"glTF", 2, total),
            struct.pack("<I4s", len(text), b"JSON"),
            text,
            struct.pack("<I4s", len(binary), b"BIN\x00"),
            bytes(binary),
        ]
    )
    packed = gzip.compress(output, 9, mtime=0)
    open(path + ".gz", "wb").write(packed)
    print(f"{path}: {len(data) / 1e6:.1f} MB -> {len(packed) / 1e6:.1f} MB")


if __name__ == "__main__":
    for argument in sys.argv[1:]:
        compress(argument)
