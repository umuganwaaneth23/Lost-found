FROM node:24-alpine

ENV NODE_ENV=production
WORKDIR /app

ARG PRISMA_SKIP_POSTINSTALL_GENERATE=true
COPY package.json package-lock.json ./
COPY backend/prisma ./backend/prisma
COPY prisma.config.ts ./
RUN npm ci --omit=dev

COPY backend/src ./backend/src
COPY backend/scripts ./backend/scripts
COPY backend/database ./backend/database
COPY backend/uploads ./backend/uploads
COPY frontend/public ./frontend/public
COPY documentation ./documentation
RUN npm run db:generate
RUN mkdir -p /app/backend/uploads \
    && chown -R node:node /app

USER node
EXPOSE 3000
CMD ["node", "backend/src/server.js"]
