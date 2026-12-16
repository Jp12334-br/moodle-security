FROM composer:2 AS composer
FROM ubuntu:24.04

ENV DEBIAN_FRONTEND=noninteractive

RUN apt-get update && apt-get install -y --no-install-recommends \
    apache2 libapache2-mod-php8.3 php8.3-cli php8.3-pgsql php8.3-xml \
    php8.3-curl php8.3-gd php8.3-imap php8.3-mbstring php8.3-soap \
    php8.3-zip php8.3-intl php8.3-opcache php8.3-xmlreader php8.3-xmlwriter \
    php8.3-simplexml php8.3-fileinfo php8.3-ctype php8.3-tokenizer \
    php8.3-exif git unzip curl ca-certificates \
    && a2enmod rewrite \
    && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
    && echo 'max_input_vars = 5000' > /etc/php/8.3/apache2/conf.d/99-moodle.ini \
    && echo 'max_input_vars = 5000' > /etc/php/8.3/cli/conf.d/99-moodle.ini \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer /usr/bin/composer /usr/local/bin/composer
ARG MOODLE_COMMIT=28fdef85e7043c8dd758af8c1a146da1419db0d0
WORKDIR /var/www/html
RUN rm -rf /var/www/html/* \
    && git init . \
    && git remote add origin https://github.com/moodle/moodle.git \
    && git fetch --depth 1 origin "$MOODLE_COMMIT" \
    && git checkout --detach FETCH_HEAD \
    && COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --prefer-dist --no-interaction \
    && rm -rf .git .github \
    && mkdir -p /var/www/moodledata \
    && chown -R www-data:www-data /var/www/html /var/www/moodledata


COPY moodle/config.php /var/www/html/config.php
COPY moodle/ssl.conf /etc/apache2/sites-available/moodle-ssl.conf
COPY moodle/apache.conf /etc/apache2/conf-available/moodle.conf
RUN a2enmod ssl headers deflate filter && a2enconf moodle && sed -i 's/access.log combined/access.log moodle_private/' /etc/apache2/sites-available/000-default.conf
COPY proctoring /var/www/html/public/mod/quiz/accessrule/proctoring
RUN set -eu; \
    vendor=/var/www/html/public/mod/quiz/accessrule/proctoring/thirdpartylibs; \
    assets=$vendor/object_detection/v1; \
    face=$vendor/face_detection/0.4.1646425229; \
    mkdir -p "$assets" "$face"; \
    curl -fLsS --retry 3 https://registry.npmjs.org/onnxruntime-web/-/onnxruntime-web-1.22.0.tgz -o /tmp/proctoring-ort.tgz; \
    echo 'e293551f9d36d003e293d0f2937fee7b3dfdcef76d71d1449b55e2d4157c7aea  /tmp/proctoring-ort.tgz' | sha256sum -c -; \
    tar -xzf /tmp/proctoring-ort.tgz -C "$assets" --strip-components=2 \
        package/dist/ort.wasm.min.js package/dist/ort-wasm-simd-threaded.mjs package/dist/ort-wasm-simd-threaded.wasm; \
    rm /tmp/proctoring-ort.tgz; \
    curl -fLsS --retry 3 https://cdn.jsdelivr.net/gh/microsoft/onnxruntime@v1.22.0/ThirdPartyNotices.txt \
        -o "$vendor/object_detection/ThirdPartyNotices-onnxruntime.txt"; \
    echo "e9e90971a8e75a9a8ac0c6412e29c1202d079998389915aa485f46c816c3b4cc  $vendor/object_detection/ThirdPartyNotices-onnxruntime.txt" | sha256sum -c -; \
    curl -fLsS --retry 3 https://huggingface.co/unileon-robotics/YOLO11-ONNX/resolve/0e2a3f195ae62a25bc038ee9665b8e4ac5b98793/dynamic/yolo11n.onnx \
        -o "$assets/yolo11n.onnx"; \
    echo "b1a053916c9d667d05a53bfb43764a0aabb11dee20795af75b8ce408760685d3  $assets/yolo11n.onnx" | sha256sum -c -; \
    curl -fLsS --retry 3 https://registry.npmjs.org/@mediapipe/face_detection/-/face_detection-0.4.1646425229.tgz -o /tmp/proctoring-face.tgz; \
    echo '0860724d3ad0de680dd5da59c0b1333f2330aa4ea969157d0aea5d7c0d6e2a95  /tmp/proctoring-face.tgz' | sha256sum -c -; \
    tar -xzf /tmp/proctoring-face.tgz -C "$face" --strip-components=1; \
    chmod -R a+rX "$face"; \
    rm /tmp/proctoring-face.tgz; \
    sed -i "s/define\['amd'\]/false/" "$face"/face_detection_solution_*wasm_bin.js; \
    dd if=/dev/urandom of="$vendor/network-probe.bin" bs=1024 count=128 status=none
COPY plugins/local/exam_seb /var/www/html/public/local/exam_seb
COPY plugins/sebsession /var/www/html/public/mod/quiz/accessrule/sebsession
COPY moodle/entrypoint.sh /usr/local/bin/entrypoint.sh
COPY moodle/install-moodle.php /opt/moodle/install-moodle.php
COPY moodle/configure.php /opt/moodle/configure.php
COPY scripts/verify.php /opt/moodle/verify.php
COPY scripts/verify-seb.php /opt/moodle/verify-seb.php
RUN find /var/www/html/public/mod/quiz/accessrule/proctoring /var/www/html/public/local/exam_seb /var/www/html/public/mod/quiz/accessrule/sebsession /opt/moodle -name "*.php" -print0 | xargs -0 -n 1 php -l > /tmp/php-lint.log \
    && sed -i 's/\r$//' /usr/local/bin/entrypoint.sh && chmod +x /usr/local/bin/entrypoint.sh
EXPOSE 80
COPY plugins/question/bank/assessmentimporter /var/www/html/public/question/bank/assessmentimporter
RUN find /var/www/html/public/question/bank/assessmentimporter -name "*.php" -print0 | xargs -0 -n 1 php -l
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
