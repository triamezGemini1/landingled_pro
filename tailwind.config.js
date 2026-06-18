/** @type {import('tailwindcss').Config} */
const config = {
  content: ['./src/**/*.{html,js}', './index.html', './versiones.html', './form-handler.js'],
  theme: {
    extend: {
      colors: {
        brand: {
          red: '#e11d48',
          blue: '#1d4ed8',
          yellow: '#fbbf24',
          black: '#000000',
          gray: '#f9fafb',
        },
        fvd: {
          blue: '#003087',
          yellow: '#FFD100',
          red: '#CC0000',
        },
      },
      fontFamily: {
        sans: ['Inter', 'sans-serif'],
      },
    },
  },
  plugins: [],
};

if (typeof module !== 'undefined' && module.exports) {
  module.exports = config;
} else if (typeof tailwind !== 'undefined') {
  tailwind.config = config;
}
