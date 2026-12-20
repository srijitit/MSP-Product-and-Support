import { Tabs } from "expo-router";
import { Ionicons } from "@expo/vector-icons";
import { useContext } from "react";
import { CartContext } from "../../context/CartContext";
import { ThemeTokens } from "../../constants/theme";

export default function TabsLayout() {
  const cart = useContext(CartContext);
  const cartCount =
    cart?.cartItems.reduce((total, item) => total + item.quantity, 0) ?? 0;

  return (
    <Tabs
      screenOptions={{
        headerShown: false,
        tabBarActiveTintColor: ThemeTokens.primary,
        tabBarInactiveTintColor: ThemeTokens.textMuted,
        tabBarHideOnKeyboard: true,
        tabBarStyle: {
          backgroundColor: ThemeTokens.surface,
          borderTopColor: ThemeTokens.border,
          borderTopWidth: 1,
          elevation: 0,
          height: 74,
          paddingTop: 8,
          paddingBottom: 8,
        },
        tabBarLabelStyle: {
          fontSize: 11,
          fontWeight: "700",
        },
      }}
    >
      <Tabs.Screen
        name="index"
        options={{
          title: "Home",
          tabBarIcon: ({ color, size }) => (
            <Ionicons name="home-outline" size={size} color={color} />
          ),
        }}
      />

      <Tabs.Screen
        name="search"
        options={{
          title: "Search",
          tabBarIcon: ({ color, size }) => (
            <Ionicons name="search-outline" size={size} color={color} />
          ),
        }}
      />

      <Tabs.Screen
        name="cart"
        options={{
          title: "Cart",
          tabBarBadge: cartCount > 0 ? String(cartCount) : undefined,
          tabBarBadgeStyle: {
            backgroundColor: ThemeTokens.primary,
            color: ThemeTokens.onPrimary,
          },
          tabBarIcon: ({ color, size }) => (
            <Ionicons name="cart-outline" size={size} color={color} />
          ),
        }}
      />

      <Tabs.Screen
        name="orders"
        options={{
          title: "My Orders",
          tabBarIcon: ({ color, size }) => (
            <Ionicons name="cube-outline" size={size} color={color} />
          ),
        }}
      />

      <Tabs.Screen
        name="profile"
        options={{
          title: "Profile",
          tabBarIcon: ({ color, size }) => (
            <Ionicons name="person-outline" size={size} color={color} />
          ),
        }}
      />
    </Tabs>
  );
}