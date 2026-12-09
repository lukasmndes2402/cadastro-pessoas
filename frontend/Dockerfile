FROM httpd:2.4-alpine

# "no-cache" = o navegador pode guardar os arquivos, mas confere com o servidor
# antes de usar. Sem isso, depois de um `docker compose up --build` o navegador
# continua rodando o JavaScript antigo por um tempo.
RUN printf '\n<Directory "/usr/local/apache2/htdocs">\n    Header set Cache-Control "no-cache"\n</Directory>\n' \
    >> /usr/local/apache2/conf/httpd.conf

COPY public/ /usr/local/apache2/htdocs/
