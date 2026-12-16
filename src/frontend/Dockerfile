# Imagen de la SPA (Vue 3 + Quasar) servida por nginx — ADR-005.
FROM node:22-alpine AS build
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --ignore-scripts
COPY . .
# La SPA llama a /api en el mismo origen; nginx lo reenvía a la API.
RUN echo "QCLI_API_URL=/api" > .env && npx quasar prepare && npx quasar build

FROM nginx:1.29-alpine
COPY docker/nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=build /app/dist/spa /usr/share/nginx/html
EXPOSE 8080
HEALTHCHECK --interval=15s --timeout=5s --retries=10 CMD wget -qO- http://127.0.0.1:8080/ >/dev/null || exit 1
