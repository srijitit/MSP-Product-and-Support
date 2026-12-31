import { Linking, Platform } from "react-native";

const isAllowedExternalUrl = (value: string): boolean => {
  try {
    const url = new URL(value);
    return (
      url.protocol === "https:" ||
      (url.protocol === "http:" &&
        (url.hostname === "localhost" || url.hostname === "127.0.0.1"))
    );
  } catch {
    return false;
  }
};

export const openExternalUrl = async (value: string): Promise<void> => {
  if (!isAllowedExternalUrl(value)) {
    throw new Error("Cannot open an unsafe external link.");
  }

  if (Platform.OS === "web") {
    if (typeof document === "undefined") {
      throw new Error("External links are unavailable in this environment.");
    }

    const link = document.createElement("a");
    link.href = value;
    link.target = "_blank";
    link.rel = "noopener noreferrer";
    document.body.appendChild(link);
    try {
      link.click();
    } finally {
      document.body.removeChild(link);
    }
    return;
  }

  await Linking.openURL(value);
};
