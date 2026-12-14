FROM node:22.21.0-bookworm-slim

RUN apt-get update \
    && apt-get upgrade -y \
    && rm -rf /var/lib/apt/lists/*

# npm 10.9.x Arborist throws "edgesOut" on npm install with this tree; npm ci is fine.
RUN npm install -g npm@11.6.2

WORKDIR /app

COPY entrypoint.sh /usr/local/bin/frontend-entrypoint.sh
RUN chmod +x /usr/local/bin/frontend-entrypoint.sh

EXPOSE 5173

ENTRYPOINT ["/usr/local/bin/frontend-entrypoint.sh"]
