# Define base image
FROM cypress/browsers:latest

# Dependencies are installed one level above the specs: docker-compose.yml
# mounts ./e2e to /var/www/html/e2e, which would hide a node_modules folder
# inside it. Node resolves packages from parent folders, and the bin folder
# is added to PATH for npx / npm scripts.
WORKDIR /var/www/html

COPY e2e/package.json e2e/package-lock.json* ./

RUN npm ci && npx cypress install

ENV PATH=/var/www/html/node_modules/.bin:$PATH

COPY e2e/ ./e2e/

WORKDIR /var/www/html/e2e
