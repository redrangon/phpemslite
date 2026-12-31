// vite.config.js
import { defineConfig } from 'vite';
import vue from '@vitejs/plugin-vue';
import path from 'path';
import fs from 'fs';
import wasm from 'vite-plugin-wasm';

// 本项目 publicDir: false（public/ 只当构建输出目录用），dev 下 vite 不会托管 public/。
// PdfViewer 在 dev 里要取 public/assets/pdfjs 下的 worker / cmaps / standard_fonts，
// 故补一个只读中间件；生产走构建产物目录，由 scripts/copy-pdfjs-assets.mjs build 后落盘，不经过这里。
// 两个前缀都挂：PdfViewer 的 PDFJS_BASE 是 '/public/assets/pdfjs/'（跟站点根走），
// 另留 '/assets/pdfjs' 兼容直接按构建输出路径引用的场景。
const pdfjsDevAssets = () => ({
    name: 'pdfjs-dev-assets',
    configureServer(server) {
        const base = path.join(__dirname, 'public', 'assets', 'pdfjs');
        const types = {
            '.js': 'application/javascript; charset=utf-8',
            '.mjs': 'application/javascript; charset=utf-8',
            '.json': 'application/json; charset=utf-8',
            '.bcmap': 'application/octet-stream',
            '.pfb': 'application/octet-stream',
            '.ttf': 'font/ttf',
            '.otf': 'font/otf'
        };
        const handler = (req, res, next) => {
            const rel = decodeURIComponent((req.url || '/').split('?')[0]);
            const file = path.join(base, rel);
            // 防目录穿越：解析后必须仍在 base 内
            if (!file.startsWith(base) || !fs.existsSync(file) || !fs.statSync(file).isFile()) {
                return next();
            }
            res.setHeader('Content-Type', types[path.extname(file)] || 'application/octet-stream');
            fs.createReadStream(file).pipe(res);
        };
        server.middlewares.use('/public/assets/pdfjs', handler);
        server.middlewares.use('/assets/pdfjs', handler);
    }
});

export default defineConfig({
    plugins: [
        vue(),
        wasm(),
        pdfjsDevAssets()
    ],
    base: './',
    publicDir:false,
    build: {
        outDir: 'public/assets',
        emptyOutDir: true,
        target: 'esnext',
        rollupOptions: {
            input: {
                main: path.resolve(__dirname, 'frontend/main.js')
            },
            output: {
                entryFileNames: '[name]-[hash].js',
                chunkFileNames: '[name]-[hash].js',
                assetFileNames: '[name]-[hash].[ext]'
            }
        }
    },
    server: {
        host: '0.0.0.0',
        port: 5173,
        proxy: {
            '/api': {
                target: 'http://127.0.0.1',
                changeOrigin: true,
                secure: false,
                rewrite: (path) => path.replace(/^\/api/, '')
            }
        }
    },
    resolve: {
        alias: {
            '@': path.resolve(__dirname, 'frontend')
        }
    },
    optimizeDeps: {
        include: ['vue', 'vue-router', 'pinia', 'axios', 'element-plus']
    }
});