import { Image } from "expo-image";
import { useMemo, useState } from "react";
import {
  type ImageStyle,
  type StyleProp,
} from "react-native";
import { brandConfig } from "../constants/brand";
import { useBrand } from "../context/BrandContext";

type BrandBannerProps = {
  style: StyleProp<ImageStyle>;
  accessibilityLabel: string;
  contentFit?: "cover" | "contain";
};

export function BrandBanner({
  style,
  accessibilityLabel,
  contentFit = "cover",
}: BrandBannerProps) {
  const { brand } = useBrand();
  const [failedUrl, setFailedUrl] = useState("");
  const fallbackActive = failedUrl === brand.bannerUrl;

  const dynamicSource = useMemo(
    () =>
      brand.bannerUrl
        ? [
            {
              uri: brand.bannerUrl,
              webMaxViewportWidth: 480,
            },
            {
              uri: brand.bannerUrl,
              webMaxViewportWidth: 960,
            },
          ]
        : [],
    [brand.bannerUrl]
  );

  return (
    <Image
      source={
        fallbackActive || dynamicSource.length === 0
          ? brandConfig.assets.banner
          : dynamicSource
      }
      style={style}
      contentFit={contentFit}
      accessibilityLabel={accessibilityLabel}
      onError={() => setFailedUrl(brand.bannerUrl)}
    />
  );
}
