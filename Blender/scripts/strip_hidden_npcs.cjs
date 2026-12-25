/**
 * Gỡ các nhân vật dựng sẵn (NPC_*) khỏi GLB của sảnh cưới.
 *
 * Trình xem luôn ẩn chúng vì đã thay bằng nhân vật 67 xương nạp riêng, nên để lại chỉ tốn
 * băng thông và bộ nhớ. Script ghi đè tệp; chạy lại sau mỗi lần xuất GLB từ Blender:
 *
 *   node Blender/scripts/strip_hidden_npcs.cjs <sảnh.glb>
 *   python Blender/scripts/compress_venue_glb.py <sảnh.glb>
 *   node Blender/scripts/build_venue_lod.mjs <sảnh.glb>
 */
const fs = require('fs');

const file = process.argv[2];
if (!file) throw new Error('Thiếu đường dẫn tệp GLB.');

const data = fs.readFileSync(file);
const jsonLength = data.readUInt32LE(12);
const gltf = JSON.parse(data.subarray(20, 20 + jsonLength));
const binary = data.subarray(28 + jsonLength);

const removed = new Set();
const removeBranch = (index) => {
    removed.add(index);
    (gltf.nodes[index].children || []).forEach(removeBranch);
};
gltf.nodes.forEach((node, index) => {
    if ((node.name || '').startsWith('NPC_')) removeBranch(index);
});
if (!removed.size) {
    console.log('Không còn NPC_* nào, giữ nguyên tệp.');
    process.exit(0);
}

/** Giữ các phần tử được dùng, trả về hàm đổi chỉ số cũ sang mới. */
const keep = (key, used) => {
    const map = new Map();
    const list = gltf[key] || [];
    gltf[key] = list.filter((_, index) => {
        if (!used.has(index)) return false;
        map.set(index, map.size);
        return true;
    });
    if (!gltf[key].length) delete gltf[key];
    return (index) => map.get(index);
};
const gather = (items, pick) => new Set((items || []).flatMap(pick).filter((index) => index !== undefined));

const newNode = keep('nodes', new Set(gltf.nodes.keys()).difference(removed));
gltf.nodes.forEach((node) => {
    if (!node.children) return;
    node.children = node.children.filter((child) => !removed.has(child)).map(newNode);
    if (!node.children.length) delete node.children;
});
gltf.scenes.forEach((scene) => {
    scene.nodes = scene.nodes.filter((index) => !removed.has(index)).map(newNode);
});

gltf.animations = (gltf.animations || []).filter((animation) => {
    animation.channels = animation.channels.filter((channel) => !removed.has(channel.target.node));
    animation.channels.forEach((channel) => { channel.target.node = newNode(channel.target.node); });
    return animation.channels.length;
});
if (!gltf.animations.length) delete gltf.animations;

const newSkin = keep('skins', gather(gltf.nodes, (node) => [node.skin]));
(gltf.skins || []).forEach((skin) => {
    skin.joints = skin.joints.map(newNode);
    if (skin.skeleton !== undefined) skin.skeleton = newNode(skin.skeleton);
});
const newMesh = keep('meshes', gather(gltf.nodes, (node) => [node.mesh]));
gltf.nodes.forEach((node) => {
    if (node.mesh !== undefined) node.mesh = newMesh(node.mesh);
    if (node.skin !== undefined) node.skin = newSkin(node.skin);
});

const primitives = gltf.meshes.flatMap((mesh) => mesh.primitives);
const newMaterial = keep('materials', gather(primitives, (primitive) => [primitive.material]));
primitives.forEach((primitive) => {
    if (primitive.material !== undefined) primitive.material = newMaterial(primitive.material);
});

const textureRefs = [];
const findTextureRefs = (value, key) => {
    if (!value || typeof value !== 'object') return;
    if (/Texture$/.test(key) && value.index !== undefined) textureRefs.push(value);
    Object.entries(value).forEach(([childKey, child]) => findTextureRefs(child, childKey));
};
gltf.materials.forEach((material) => findTextureRefs(material, ''));
const newTexture = keep('textures', gather(textureRefs, (ref) => [ref.index]));
textureRefs.forEach((ref) => { ref.index = newTexture(ref.index); });

const imageHolders = gltf.textures.flatMap((texture) => [texture, ...Object.values(texture.extensions || {})])
    .filter((holder) => holder.source !== undefined);
const newImage = keep('images', gather(imageHolders, (holder) => [holder.source]));
imageHolders.forEach((holder) => { holder.source = newImage(holder.source); });

const accessorSlots = [
    ...primitives.flatMap((primitive) => [
        [primitive, 'indices'],
        ...[primitive.attributes, ...(primitive.targets || [])].flatMap((set) => Object.keys(set).map((name) => [set, name])),
    ]),
    ...(gltf.skins || []).map((skin) => [skin, 'inverseBindMatrices']),
    ...(gltf.animations || []).flatMap((animation) => animation.samplers.flatMap((sampler) => [[sampler, 'input'], [sampler, 'output']])),
].filter(([holder, key]) => holder[key] !== undefined);
const newAccessor = keep('accessors', gather(accessorSlots, ([holder, key]) => [holder[key]]));
accessorSlots.forEach(([holder, key]) => { holder[key] = newAccessor(holder[key]); });

const viewUsers = [...gltf.accessors, ...gltf.images].filter((item) => item.bufferView !== undefined);
const newView = keep('bufferViews', gather(viewUsers, (item) => [item.bufferView]));
viewUsers.forEach((item) => { item.bufferView = newView(item.bufferView); });

const chunks = [];
let offset = 0;
gltf.bufferViews.forEach((view) => {
    const start = view.byteOffset || 0;
    const padding = -view.byteLength & 3;
    chunks.push(binary.subarray(start, start + view.byteLength), Buffer.alloc(padding));
    view.byteOffset = offset;
    offset += view.byteLength + padding;
});
gltf.buffers = [{ byteLength: offset }];

let json = Buffer.from(JSON.stringify(gltf));
json = Buffer.concat([json, Buffer.alloc(-json.length & 3, ' ')]);
const header = Buffer.alloc(20);
header.write('glTF', 0);
header.writeUInt32LE(2, 4);
header.writeUInt32LE(28 + json.length + offset, 8);
header.writeUInt32LE(json.length, 12);
header.write('JSON', 16);
const binaryHeader = Buffer.alloc(8);
binaryHeader.writeUInt32LE(offset, 0);
binaryHeader.write('BIN\0', 4);

const output = Buffer.concat([header, json, binaryHeader, ...chunks]);
fs.writeFileSync(file, output);
console.log(`Gỡ ${removed.size} nút: ${(data.length / 1e6).toFixed(1)} MB -> ${(output.length / 1e6).toFixed(1)} MB`);
