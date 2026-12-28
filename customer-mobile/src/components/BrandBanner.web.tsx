import { Image, type ImageSource } from "expo-image";
import resolveAssetSource from "expo-image/src/utils/resolveAssetSource.web";
import { useMemo, useState } from "react";
import type { ImageStyle, StyleProp } from "react-native";
import { brandConfig } from "../constants/brand";
import { useBrand } from "../context/BrandContext";

type BrandBannerProps = {
  style: StyleProp<ImageStyle>;
  accessibilityLabel: string;
  contentFit?: "cover" | "contain";
};

const createResponsiveSources = (
  assets: readonly number[],
): ImageSource[] =>
  assets.map((asset, index) => {
    const resolved = resolveAssetSource(asset);

    return {
      uri: resolved?.uri ?? "",
      width: index === 0 ? 480 : 960,
      webMaxViewportWidth: index === 0 ? 480 : 960,
    };
  });

export function BrandBanner({
  style,
  accessibilityLabel,
  contentFit = "cover",
}: BrandBannerProps) {
  const { brand } = useBrand();
  const [failedUrl, setFailedUrl] = useState("");
  const fallbackActive = failedUrl === brand.bannerUrl;

  const fallbackSource = useMemo(
    () => createResponsiveSources(brandConfig.assetVariants.banner),
    []
  );

  const dynamicSource = useMemo(
    () =>
      brand.bannerUrl
        ? [
            {
              uri: brand.bannerUrl,
              width: 480,
              webMaxViewportWidth: 480,
            },
            {
              uri: brand.bannerUrl,
              width: 960,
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
          ? fallbackSource
          : dynamicSource
      }
      style={style}
      contentFit={contentFit}
      accessibilityLabel={accessibilityLabel}
      responsivePolicy="static"
      onError={() => setFailedUrl(brand.bannerUrl)}
    />
  );
}
