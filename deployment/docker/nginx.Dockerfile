FROM nginx:1.27.3-alpine
COPY deployment/nginx/nginx.conf /etc/nginx/nginx.conf
COPY deployment/nginx/conf.d/app.conf /etc/nginx/conf.d/default.conf
EXPOSE 80
