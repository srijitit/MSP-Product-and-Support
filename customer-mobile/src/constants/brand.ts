export const brandConfig = {
  name: "MSP PRODUCTS & PUBLISHING",
  tagline: "Come, Ask, Order and Celebrate",
  colors: {
    primary: "#B7102E",
    primarySoft: "#FFF0F2",
    secondary: "#7A1F2C",
    accent: "#F2B01A",
    background: "#FFF7F1",
    surface: "#FFFFFF",
    border: "#E8DED5",
    text: "#222222",
    textMuted: "#706B67",
    onPrimary: "#FFFFFF",
    success: "#22C55E",
    danger: "#D93B3B",
  },
  typography: {
    display:
      "'Noto Sans Bengali', 'Noto Sans', Spline Sans, Inter, ui-sans-serif, system-ui, sans-serif",
    serif: "Playfair Display, Georgia, 'Times New Roman', serif",
    weights: {
      regular: 400,
      medium: 500,
      semibold: 600,
      bold: 700,
      extraBold: 800,
    },
  },
  assets: {
    logo: require("../../assets/images/restaurant-logo.jpeg"),
    banner: require("../../assets/images/restaurant-logo.jpeg"),
  },
  assetPaths: {
    logo: "../../assets/images/restaurant-logo.jpeg",
    banner: "../../assets/images/restaurant-logo.jpeg",
  },
} as const;

export type BrandConfig = typeof brandConfig;
