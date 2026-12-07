import { defineConfig } from 'vite';
import path from 'path';

/**
 * 멘토링 미팅룸 3D 엔진 별도 번들 (three.js 포함)
 *
 * 메인 컴포넌트 번들에 넣으면 모든 화면이 three.js 를 받게 된다 — 미팅룸 화면에 들어올 때만
 * MeetingRoom 컴포넌트가 이 파일을 불러온다. 결과: dist/js/meeting-room-engine.iife.js (window.DidimdolMeetingEngine)
 */
export default defineConfig({
  build: {
    lib: {
      entry: path.resolve(__dirname, 'src/meeting-room/engine.js'),
      name: 'DidimdolMeetingEngine',
      formats: ['iife'],
    },
    outDir: 'dist',
    emptyOutDir: false, // 메인 번들·동봉 vendor 보존
    sourcemap: !['0', 'false'].includes(process.env.G7_BUILD_SOURCEMAP ?? ''),
    rollupOptions: {
      output: { entryFileNames: 'js/meeting-room-engine.iife.js' },
    },
    minify: 'esbuild',
    target: 'es2020',
    chunkSizeWarningLimit: 900,
  },
});
