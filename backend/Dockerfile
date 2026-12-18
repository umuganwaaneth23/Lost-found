FROM node:24-alpine

ENV NODE_ENV=production
WORKDIR /app

ARG PRISMA_SKIP_POSTINSTALL_GENERATE=true
COPY backend/package.json backend/package-lock.json ./backend/
COPY frontend/package.json frontend/package-lock.json ./frontend/
COPY backend/prisma ./backend/prisma
COPY backend/prisma.config.ts ./backend/
RUN npm ci --prefix backend --omit=dev
RUN npm ci --prefix frontend --include=dev

COPY backend/src ./backend/src
COPY backend/scripts ./backend/scripts
COPY backend/database ./backend/database
COPY backend/uploads ./backend/uploads
COPY frontend/public ./frontend/public
COPY frontend/index.html ./frontend/
COPY frontend/src ./frontend/src
COPY frontend/vite.config.ts frontend/tsconfig*.json ./frontend/
COPY backend/documentation ./backend/documentation
RUN npm --prefix backend run db:generate
RUN npm --prefix frontend run build
RUN mkdir -p /app/backend/uploads \
    && chown -R node:node /app

USER node
EXPOSE 3000
CMD ["node", "backend/src/server.js"]
