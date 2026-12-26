/** @type {import('tailwindcss').Config} */
module.exports = {
  content: ['./app/views/**/*.php', './public/assets/js/*.js'],
  theme: {
    extend: {
      colors: {
        brand: { 50: '#ecf7f6', 100: '#d3edea', 500: '#1f8a85', 600: '#17625f', 700: '#114c4a' },
      },
      fontFamily: { sans: ['Jakarta', 'ui-sans-serif', 'system-ui', 'Segoe UI', 'Roboto', 'sans-serif'] },
    },
  },
  plugins: [],
};
