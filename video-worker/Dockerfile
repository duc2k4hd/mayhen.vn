# Video Render Worker — Node.js + Chromium (Playwright) + FFmpeg.
# Tag ảnh phải trùng đúng phiên bản playwright-core trong package.json (1.65.1).
FROM mcr.microsoft.com/playwright:v1.65.1-noble

RUN apt-get update \
    && apt-get install -y --no-install-recommends ffmpeg fonts-noto-core fonts-noto-color-emoji \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --omit=dev
COPY src ./src

ENV NODE_ENV=production \
    PORT=8787 \
    HOST=0.0.0.0 \
    WORK_DIR=/data \
    MAX_CONCURRENT=1

VOLUME ["/data"]
EXPOSE 8787

# Chạy bằng user không phải root (ảnh Playwright có sẵn user pwuser)
RUN mkdir -p /data && chown -R pwuser:pwuser /data /app
USER pwuser

HEALTHCHECK --interval=30s --timeout=5s CMD node -e "fetch('http://127.0.0.1:'+process.env.PORT+'/healthz').then(r=>process.exit(r.ok?0:1)).catch(()=>process.exit(1))"

CMD ["node", "src/server.mjs"]
