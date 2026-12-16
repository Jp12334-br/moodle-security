#!/usr/bin/env node
/**
 * build_amd.js — Script de minificação para amd/src/ → amd/build/
 *
 * Uso:
 *   node build_amd.js
 *
 * Requisitos:
 *   npm install uglify-js
 *
 * Este script deve ser executado na raiz do plugin:
 *   C:\...\quizaccess_proctoring\
 */

const UglifyJS = require('uglify-js');
const fs = require('fs');
const path = require('path');

const srcDir   = path.join(__dirname, 'amd', 'src');
const buildDir = path.join(__dirname, 'amd', 'build');

// Arquivos a minificar
const targets = [
    'camera.js',
    'object_monitor.js',
    'object_detector.js',
    'face_detector.js',
    'preflight_check.js',
    'proctoring.js',
    'validateFace.js',
    'startAttempt.js',
    'manualInstructions.js',
];

let hasErrors = false;

targets.forEach(function(filename) {
    const srcPath   = path.join(srcDir, filename);
    const buildPath = path.join(buildDir, filename.replace('.js', '.min.js'));
    const mapPath   = buildPath + '.map';

    if (!fs.existsSync(srcPath)) {
        console.warn('[SKIP] Não encontrado:', srcPath);
        return;
    }

    const source = fs.readFileSync(srcPath, 'utf8');

    const result = UglifyJS.minify(source, {
        sourceMap: {
            filename: filename.replace('.js', '.min.js'),
            url:      filename.replace('.js', '.min.js') + '.map',
        },
        output: {
            comments: /^!|@license|@preserve/,
        },
    });

    if (result.error) {
        console.error('[ERROR]', filename, result.error);
        hasErrors = true;
        return;
    }

    fs.writeFileSync(buildPath, result.code, 'utf8');
    if (result.map) {
        fs.writeFileSync(mapPath, result.map, 'utf8');
    }

    const originalSize = Buffer.byteLength(source, 'utf8');
    const minifiedSize = Buffer.byteLength(result.code, 'utf8');
    const reduction    = ((1 - minifiedSize / originalSize) * 100).toFixed(1);

    console.log('[OK]', filename, '→',
        (originalSize / 1024).toFixed(1) + 'KB',
        '→',
        (minifiedSize / 1024).toFixed(1) + 'KB',
        '(' + reduction + '% redução)');
});

if (hasErrors) {
    process.exit(1);
} else {
    console.log('\n✅ Build concluído com sucesso!');
    console.log('   Lembre de purgar o cache do Moodle:');
    console.log('   php admin/cli/purge_caches.php');
}
