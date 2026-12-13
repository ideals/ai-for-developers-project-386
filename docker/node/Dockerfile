FROM node:22-alpine

WORKDIR /app

COPY frontend/package*.json ./
#@RUN npm install

COPY frontend .

EXPOSE 5173

# Флаг --host обязателен для доступа к dev-серверу снаружи контейнера
CMD ["npm", "run", "dev", "--", "--host", "0.0.0.0"]
