import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { App } from './App';
import { initTheme } from './lib/theme';
import './styles/app.css';

// Terapkan tema tersimpan sebelum React render pertama (tanpa inline <script>)
initTheme();

const container = document.getElementById('app');

if (container) {
  createRoot(container).render(
    <StrictMode>
      <App />
    </StrictMode>,
  );
}
