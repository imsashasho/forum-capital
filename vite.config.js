import { defineConfig } from 'vite';
import laravel, { refreshPaths } from 'laravel-vite-plugin';
import fs from 'fs';
import { createSvgIconsPlugin } from 'vite-plugin-svg-icons';
import path from 'path';

const envFile = path.resolve(__dirname, 'resources/s3d/s3d/styles/_env.scss');

const fontsUrl = '/s3d/fonts/';
const imagesUrl = '/s3d/images';

fs.writeFileSync(
    envFile,
    `
$ENV_fonts_url: '${fontsUrl}';
$ENV_images_url: '${imagesUrl}';
`,
);

const envFilePosix = envFile.replace(/\\/g, '/');

export default defineConfig({
    define: {
        'import.meta.env.defaultProjectPath': JSON.stringify('/'),
        'import.meta.env.defaultModulePath': JSON.stringify('/s3d'),
        'import.meta.env.defaultStaticPath': JSON.stringify('/s3d/static'),
    },
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/s3d/s3d/scripts/index-app.js',
            ],
            refresh: [
                ...refreshPaths,
                'public/s3d/static/settings.json',
            ],
        }),
        createSvgIconsPlugin({
            iconDirs: [path.resolve(process.cwd(), 'resources/s3d/s3d/svg-sprite')],
            symbolId: 'icon-[name]',
            inject: 'body-first',
            customDomId: '__svg__icons__dom__',
            svgoOptions: {
                plugins: [
                    {
                        name: 'removeAttrs',
                        params: {
                            attrs: 'svg:fill',
                        },
                    },
                ],
            },
        }),
    ],

    resolve: {
        alias: {
            '@s3d': path.resolve(__dirname, 'resources/s3d/s3d'),
            '@s3d2': path.resolve(__dirname, 'resources/s3d/s3d2'),
            '@node_modules': path.resolve(__dirname, 'node_modules'),
            '@static': path.resolve(__dirname, 'resources/s3d/static'),
        },
    },

    css: {
        devSourcemap: true,
        preprocessorOptions: {
            scss: {
                additionalData: `@use "${envFilePosix}" as *;\n`,
                loadPaths: [path.resolve(__dirname)],
            },
        },
    },

    esbuild: {
        // drop: ['console', 'debugger'],
    },

    build: {
        rollupOptions: {
            output: {
                entryFileNames: 'assets/s3d/scripts/[name].js',
                chunkFileNames: 'assets/s3d/scripts/[name].js',
                assetFileNames: (assetInfo) => {
                    const assetName =
                        assetInfo.name ||
                        (assetInfo.names && assetInfo.names[0]) ||
                        '';
                    if (assetName.endsWith('.css')) {
                        if (assetName === 'app.css') {
                            return 'assets/s3d/styles/s3d.min[extname]';
                        }
                        return 'assets/s3d/styles/s3d.min2[extname]';
                    }
                    if (
                        assetInfo.name &&
                        /\.(woff|woff2|ttf|eot|otf)$/.test(assetInfo.name)
                    ) {
                        const parts = assetInfo.name.split('/');
                        const fontFolder = parts.slice(-2, -1)[0];
                        if (fontFolder === 'fonts') {
                            return `assets/s3d/fonts/${parts.slice(-1)[0]}`;
                        }
                        return 'assets/s3d/fonts/[name][extname]';
                    }
                    return 'assets/s3d/[name][extname]';
                },
            },
        },
    },

    server: {
        host: 'localhost',
        port: 5173,
        cors: true,
        hmr: {
            host: 'localhost',
        },
    },
});
