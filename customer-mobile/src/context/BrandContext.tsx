import {
  createContext,
  useContext,
  useEffect,
  useMemo,
  useState,
  type PropsWithChildren,
} from "react";
import { AppState, Platform } from "react-native";
import { brandConfig } from "../constants/brand";
import { fetchBrandSettings, type BrandSettings } from "../services/api";

type BrandContextValue = {
  brand: BrandSettings;
};

const fallbackBrand: BrandSettings = {
  name: brandConfig.name,
  tagline: brandConfig.tagline,
  announcement: "",
  bannerUrl: "",
  supportPhone: null,
  displayPhone: null,
  supportEmail: null,
  invoiceFooterNote: "",
  gstin: null,
  whatsappNumber: null,
  whatsappSupportGreeting: "Hello! I need help with my order.",
  whatsappOrderGreeting: "Hello! Please find my order details below.",
  upiEnabled: false,
  codEnabled: true,
  codMaxOrderAmount: 1000,
};

const BrandContext = createContext<BrandContextValue | null>(null);

export function BrandProvider({ children }: PropsWithChildren) {
  const [brand, setBrand] = useState<BrandSettings>(fallbackBrand);

  useEffect(() => {
    let active = true;

    const refreshBrandSettings = async () => {
      try {
        const settings = await fetchBrandSettings();
        if (active) setBrand(settings);
      } catch (error) {
        console.warn("Failed to load brand settings:", error);
      }
    };

    const handleVisibilityChange = () => {
      if (document.visibilityState === "visible") {
        void refreshBrandSettings();
      }
    };

    void refreshBrandSettings();
    const appStateSubscription = AppState.addEventListener("change", (state) => {
      if (state === "active") void refreshBrandSettings();
    });

    if (Platform.OS === "web" && typeof document !== "undefined") {
      document.addEventListener("visibilitychange", handleVisibilityChange);
    }

    return () => {
      active = false;
      appStateSubscription.remove();
      if (Platform.OS === "web" && typeof document !== "undefined") {
        document.removeEventListener("visibilitychange", handleVisibilityChange);
      }
    };
  }, []);

  const value = useMemo(() => ({ brand }), [brand]);

  return <BrandContext.Provider value={value}>{children}</BrandContext.Provider>;
}

export function useBrand(): BrandContextValue {
  const context = useContext(BrandContext);

  if (!context) {
    throw new Error("useBrand must be used within BrandProvider");
  }

  return context;
}
