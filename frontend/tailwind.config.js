/** @type {import('tailwindcss').Config} */
export default {
  content: ['./index.html', './src/**/*.{js,jsx}'],
  theme: {
    extend: {
      colors: {
        ink: '#0B1F3A',
        runway: '#1E3A5F',
        beacon: '#F2A93B',
        cloud: '#F7F9FC',
      },
    },
  },
  plugins: [],
}
