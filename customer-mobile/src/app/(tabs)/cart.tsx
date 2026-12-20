import {
    Alert,
    Image,
    SafeAreaView,
    ScrollView,
    StyleSheet,
    Text,
    TouchableOpacity,
    View,
} from "react-native";

import { router } from "expo-router";
import { useContext, useState } from "react";
import { useAuth } from "../../context/AuthContext";
import { CartContext } from "../../context/CartContext";
import { useOrders } from "../../context/OrderContext";
import { createCustomerOrder } from "../../services/orders";
import { Radius, ThemeTokens } from "../../constants/theme";

export default function CartScreen() {
  const cart = useContext(CartContext);
  const { createOrder } = useOrders();
  const { customer } = useAuth();
  const [checkoutLoading, setCheckoutLoading] = useState(false);

  if (!cart) {
    return null;
  }

  const { cartItems, addToCart, removeFromCart, clearCart } = cart;

  const subtotal = cartItems.reduce(
    (total, item) => total + item.price * item.quantity,
    0
  );

  const deliveryFee = cartItems.length > 0 ? 40 : 0;

  const total = subtotal + deliveryFee;

  const renderCartImage = (image: string) => {
    const hasValidImage =
      image.startsWith("http://") ||
      image.startsWith("https://") ||
      image.startsWith("/") ||
      image.startsWith("storage/") ||
      image.startsWith("images/");

    if (!hasValidImage) {
      return <Text style={styles.foodImage}>{image || "🍽️"}</Text>;
    }

    return (
      <Image
        source={{ uri: image }}
        style={styles.foodImageAsset}
        resizeMode="cover"
      />
    );
  };

  const handleCheckout = async () => {
    if (cartItems.length === 0) return;

    if (!customer) {
      router.push("/(tabs)/profile");
      return;
    }

    if (!customer.address) {
      Alert.alert("Delivery address required", "Please create an account with a delivery address before ordering.");
      router.push("/(tabs)/profile");
      return;
    }

    setCheckoutLoading(true);

    try {
      const order = await createCustomerOrder({
        customerName: customer.name,
        phone: customer.phone,
        address: customer.address,
        items: cartItems,
      });

      createOrder(order);
      clearCart();
      router.push({ pathname: "/order-success", params: { total: order.total.toString() } });
    } catch (error) {
      Alert.alert(
        "Order failed",
        error instanceof Error ? error.message : "Unable to place order."
      );
    } finally {
      setCheckoutLoading(false);
    }
  };

  // Empty Cart
  if (cartItems.length === 0) {
    return (
      <SafeAreaView style={styles.container}>
        <View style={styles.emptyContainer}>
          <Text style={styles.emptyIcon}>🛒</Text>

          <Text style={styles.emptyTitle}>
            Your cart is empty
          </Text>

          <Text style={styles.emptyText}>
            Looks like you haven't added anything yet.
          </Text>
        </View>
      </SafeAreaView>
    );
  }

  return (
    <SafeAreaView style={styles.container}>
      <ScrollView
        showsVerticalScrollIndicator={false}
        contentContainerStyle={styles.scrollContent}
      >
        {/* Header */}
        <View style={styles.header}>
          <Text style={styles.title}>My Cart</Text>

          <Text style={styles.itemCount}>
            {cartItems.length} item
            {cartItems.length > 1 ? "s" : ""}
          </Text>
        </View>

        {/* Cart Items */}
        <View style={styles.itemsContainer}>
          {cartItems.map((item) => (
            <View key={item.id} style={styles.cartItem}>
              
              <View style={styles.imageContainer}>
                {renderCartImage(item.image)}
              </View>

              <View style={styles.itemDetails}>
                <Text style={styles.itemName}>
                  {item.name}
                </Text>

                <Text style={styles.itemPrice}>
                  ₹{item.price}
                </Text>

                {/* Quantity */}
                <View style={styles.quantityContainer}>
                  <TouchableOpacity
                    style={styles.quantityButton}
                    onPress={() => removeFromCart(item.id)}
                  >
                    <Text style={styles.quantityButtonText}>
                      −
                    </Text>
                  </TouchableOpacity>

                  <Text style={styles.quantity}>
                    {item.quantity}
                  </Text>

                  <TouchableOpacity
                    style={styles.quantityButton}
                    onPress={() =>
                      addToCart({
                        id: item.id,
                        name: item.name,
                        price: item.price,
                        image: item.image,
                      })
                    }
                  >
                    <Text style={styles.quantityButtonText}>
                      +
                    </Text>
                  </TouchableOpacity>
                </View>
              </View>

              <Text style={styles.totalPrice}>
                ₹{item.price * item.quantity}
              </Text>
            </View>
          ))}
        </View>

        {/* Bill Details */}
        <View style={styles.billContainer}>
          <Text style={styles.billTitle}>
            Bill Details
          </Text>

          <View style={styles.billRow}>
            <Text style={styles.billLabel}>Subtotal</Text>
            <Text style={styles.billValue}>
              ₹{subtotal}
            </Text>
          </View>

          <View style={styles.billRow}>
            <Text style={styles.billLabel}>
              Delivery Fee
            </Text>
            <Text style={styles.billValue}>
              ₹{deliveryFee}
            </Text>
          </View>

          <View style={styles.divider} />

          <View style={styles.totalRow}>
            <Text style={styles.totalLabel}>
              Total
            </Text>

            <Text style={styles.totalValue}>
              ₹{total}
            </Text>
          </View>
        </View>

      </ScrollView>

      {/* Checkout Button */}
      <View style={styles.checkoutContainer}>
        <TouchableOpacity
          style={[styles.checkoutButton, checkoutLoading && styles.checkoutButtonDisabled]}
          onPress={handleCheckout}
          disabled={checkoutLoading}
        >
          <Text style={styles.checkoutText}>
            {checkoutLoading ? "Placing order..." : `Place Order ₹${total}`}
          </Text>
        </TouchableOpacity>
      </View>

    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: ThemeTokens.background,
  },

  scrollContent: {
    paddingBottom: 100,
  },

  header: {
    paddingHorizontal: 20,
    paddingTop: 20,
    paddingBottom: 15,
  },

  title: {
    fontSize: 28,
    fontWeight: "bold",
    color: ThemeTokens.text,
  },

  itemCount: {
    fontSize: 14,
    color: ThemeTokens.textMuted,
    marginTop: 5,
  },

  itemsContainer: {
    paddingHorizontal: 20,
  },

  cartItem: {
    backgroundColor: ThemeTokens.surface,
    borderRadius: Radius.md,
    padding: 12,
    marginBottom: 15,
    flexDirection: "row",
    alignItems: "center",
  },

  imageContainer: {
    width: 75,
    height: 75,
    backgroundColor: ThemeTokens.primarySoft,
    borderRadius: Radius.md,
    justifyContent: "center",
    alignItems: "center",
  },

  foodImage: {
    fontSize: 40,
  },

  foodImageAsset: {
    width: "100%",
    height: "100%",
    borderRadius: Radius.md,
  },

  itemDetails: {
    flex: 1,
    marginLeft: 12,
  },

  itemName: {
    fontSize: 16,
    fontWeight: "bold",
    color: ThemeTokens.text,
  },

  itemPrice: {
    fontSize: 15,
    color: ThemeTokens.primary,
    fontWeight: "bold",
    marginTop: 5,
  },

  quantityContainer: {
    flexDirection: "row",
    alignItems: "center",
    marginTop: 10,
  },

  quantityButton: {
    width: 30,
    height: 30,
    borderRadius: Radius.xs,
    backgroundColor: ThemeTokens.primarySoft,
    justifyContent: "center",
    alignItems: "center",
  },

  quantityButtonText: {
    fontSize: 20,
    fontWeight: "bold",
    color: ThemeTokens.primary,
  },

  quantity: {
    fontSize: 16,
    fontWeight: "bold",
    marginHorizontal: 14,
    color: ThemeTokens.text,
  },

  totalPrice: {
    fontSize: 16,
    fontWeight: "bold",
    color: ThemeTokens.text,
    alignSelf: "flex-start",
    marginTop: 5,
  },

  billContainer: {
    backgroundColor: ThemeTokens.surface,
    marginHorizontal: 20,
    marginTop: 10,
    padding: 18,
    borderRadius: 18,
  },

  billTitle: {
    fontSize: 18,
    fontWeight: "bold",
    color: ThemeTokens.text,
    marginBottom: 15,
  },

  billRow: {
    flexDirection: "row",
    justifyContent: "space-between",
    marginBottom: 12,
  },

  billLabel: {
    fontSize: 15,
    color: ThemeTokens.textMuted,
  },

  billValue: {
    fontSize: 15,
    fontWeight: "600",
    color: ThemeTokens.text,
  },

  divider: {
    height: 1,
    backgroundColor: ThemeTokens.border,
    marginVertical: 10,
  },

  totalRow: {
    flexDirection: "row",
    justifyContent: "space-between",
  },

  totalLabel: {
    fontSize: 19,
    fontWeight: "bold",
    color: ThemeTokens.text,
  },

  totalValue: {
    fontSize: 19,
    fontWeight: "bold",
    color: ThemeTokens.primary,
  },

  checkoutContainer: {
    position: "absolute",
    bottom: 0,
    left: 0,
    right: 0,
    backgroundColor: ThemeTokens.surface,
    padding: 15,
  },

  checkoutButton: {
    height: 55,
    backgroundColor: ThemeTokens.primary,
    borderRadius: Radius.md,
    justifyContent: "center",
    alignItems: "center",
  },
  checkoutButtonDisabled: {
    opacity: 0.65,
  },

  checkoutText: {
    color: ThemeTokens.onPrimary,
    fontSize: 16,
    fontWeight: "bold",
  },

  emptyContainer: {
    flex: 1,
    justifyContent: "center",
    alignItems: "center",
    paddingHorizontal: 40,
  },

  emptyIcon: {
    fontSize: 70,
  },

  emptyTitle: {
    fontSize: 22,
    fontWeight: "bold",
    color: ThemeTokens.text,
    marginTop: 15,
  },

  emptyText: {
    fontSize: 15,
    color: ThemeTokens.textMuted,
    textAlign: "center",
    marginTop: 8,
  },
});