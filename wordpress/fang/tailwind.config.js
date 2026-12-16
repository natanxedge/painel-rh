// Configuração do Tailwind do tema Fang.
// Depois de mudar classes nos .php/.js ou em assets/css/src/tema.css, rode: npm run build
module.exports = {
    content: ["./*.php", "./template-parts/**/*.php", "./page-templates/**/*.php", "./inc/**/*.php", "./assets/js/tema.js"],
    theme: {
        // Larguras padrão do Tailwind em todas as páginas: a classe "container" segue os breakpoints
        // sm 640px, md 768px, lg 1024px, xl 1280px e 2xl 1536px (os valores de fábrica do Tailwind).
        container: {
            center: true,
            padding: "1rem"
        },
        extend: {
            fontFamily: {
                titulo: ['"Changa One"', "system-ui", "sans-serif"],
                texto: ["Telex", "system-ui", "sans-serif"],
                sans: ["Telex", "system-ui", "sans-serif"],
                simbolo: ['"Noto Sans SC"', "sans-serif"]
            },
            colors: {
                fang: {
                    DEFAULT: "#ff8c00",
                    escuro: "#c96f00",
                    claro: "#fff4e5",
                    vermelho: "#ff0000"
                }
            },
            typography: ({ theme }) => ({
                fang: {
                    css: {
                        "--tw-prose-body": theme("colors.slate.700"),
                        "--tw-prose-headings": theme("colors.slate.900"),
                        "--tw-prose-links": theme("colors.fang.escuro"),
                        "--tw-prose-bold": theme("colors.slate.900"),
                        "--tw-prose-quotes": theme("colors.slate.800"),
                        "--tw-prose-quote-borders": theme("colors.fang.DEFAULT"),
                        "--tw-prose-bullets": theme("colors.fang.DEFAULT"),
                        "--tw-prose-counters": theme("colors.fang.escuro")
                    }
                }
            })
        }
    },
    plugins: [require("@tailwindcss/typography")]
};
