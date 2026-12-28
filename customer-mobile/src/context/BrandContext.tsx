import {
  createContext,
  useContext,
  useEffect,
  useMemo,
  useState,
  type PropsWithChildren,
} from "react";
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
};

const BrandContext = createContext<BrandContextValue | null>(null);

export function BrandProvider({ children }: PropsWithChildren) {
  const [brand, setBrand] = useState<BrandSettings>(fallbackBrand);

  useEffect(() => {
    let active = true;

    fetchBrandSettings()
      .then((settings) => {
        if (active) {
          setBrand(settings);
        }
      })
      .catch((error: unknown) => {
        console.warn("Failed to load brand settings:", error);
      });

    return () => {
      active = false;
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
