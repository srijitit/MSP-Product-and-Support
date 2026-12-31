import {
  PlayfairDisplay_600SemiBold_Italic,
  PlayfairDisplay_700Bold,
  useFonts,
} from "@expo-google-fonts/playfair-display";
import { Stack } from "expo-router";
import { View } from "react-native";
import WhatsAppActionButton from "../components/WhatsAppActionButton";
import { AuthProvider } from "../context/AuthContext";
import { CartProvider } from "../context/CartContext";
import { OrderProvider } from "../context/OrderContext";
import { BrandProvider } from "../context/BrandContext";
import { useBrand } from "../context/BrandContext";
import { buildWhatsAppSupportMessage } from "../services/whatsapp";

export default function RootLayout() {
  const [fontsLoaded, fontError] = useFonts({
    PlayfairDisplay_700Bold,
    PlayfairDisplay_600SemiBold_Italic,
  });

  if (fontError) {
    throw fontError;
  }

  if (!fontsLoaded) {
    return null;
  }

  return (
    <BrandProvider>
      <AuthProvider>
        <OrderProvider>
          <CartProvider>
            <RootNavigation />
          </CartProvider>
        </OrderProvider>
      </AuthProvider>
    </BrandProvider>
  );
}

function RootNavigation() {
  const { brand } = useBrand();

  return (
    <View style={{ flex: 1 }}>
      <Stack screenOptions={{ headerShown: false }} />
      <WhatsAppActionButton
        label="WhatsApp support"
        message={buildWhatsAppSupportMessage(
          brand.whatsappSupportGreeting,
          brand.name
        )}
        floating
      />
    </View>
  );
}

 