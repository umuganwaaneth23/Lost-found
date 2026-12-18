FROM node:24-alpine

ENV NODE_ENV=production
WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --omit=dev

COPY src ./src
COPY scripts ./scripts
COPY database ./database
COPY documentation ./documentation
RUN mkdir -p /app/backend/uploads \
    && chown -R node:node /app

USER node
EXPOSE 3000
CMD ["node", "src/server.js"]
