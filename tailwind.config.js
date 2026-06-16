/** @type {import('tailwindcss').Config} */
module.exports = {
  content: ["./src/**/*.{html,js}"],
  theme: {
    extend: {
      colors: {
        // Paleta Institucional Consistente
        brand: {
          red: '#e11d48',    // Rojo corporativo para CTAs
          blue: '#1d4ed8',   // Azul institucional
          yellow: '#fbbf24', // Amarillo institucional
          black: '#000000',  // Negro puro
          gray: '#f9fafb',   // Gris neutro para fondos
        }
      },
      fontFamily: {
        sans: ['Inter', 'sans-serif'], // Tipografía moderna y legible
      }
    },
  },
  plugins: [],
}