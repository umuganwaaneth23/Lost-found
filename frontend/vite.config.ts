import { defineConfig } from "vite";
import react from "@vitejs/plugin-react";

export default defineConfig({
  plugins: [react()],
  server: {
    host: "0.0.0.0",
    proxy: {
      "/backend": "http://127.0.0.1:4000",
    },
  },
  test: {
    environment: "node",
  },
});
