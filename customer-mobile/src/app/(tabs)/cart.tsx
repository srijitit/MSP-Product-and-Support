import {
    Image,
    SafeAreaView,
    ScrollView,
    StyleSheet,
    Text,
    TextInput,
    TouchableOpacity,
    useWindowDimensions,
    View,
} from "react-native";

import { router } from "expo-router";
import { useContext, useState } from "react";
import { useAuth } from "../../context/AuthContext";
import { CartContext } from "../../context/CartContext";
import { useOrders } from "../../context/OrderContext";
import { createCustomerOrder } from "../../services/orders";
import type { CheckoutDetails } from "../../services/checkout";
import CheckoutModal from "../../components/CheckoutModal";
import { Radius, ThemeTokens } from "../../constants/theme";
import {
    calculateCartItemCount,
    calculateCartSubtotal,
} from "../../utils/cart-calculations";
import { getResponsiveLayout } from "../../utils/layout";

export default function CartScreen() {
  const cart = useContext(CartContext);
  const { createOrder } = useOrders();
  const { customer } = useAuth();
  const { width } = useWindowDimensions();
  const layout = getResponsiveLayout(width);
  const [checkoutVisible, setCheckoutVisible] = useState(false);

  if (!cart) {
    return null;
  }

  const {
    cartItems,
    increaseQuantity,
    decreaseQuantity,
    removeFromCart,
    updateNotes,
    clearCart,
    syncError,
    syncing,
    retrySync,
  } = cart;

  const subtotal = calculateCartSubtotal(cartItems);
  const cartCount = calculateCartItemCount(cartItems);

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

  const handleConfirm = async (
    details: CheckoutDetails,
    paymentMode: "cash_on_delivery" | "upi",
    idempotencyKey: string
  ) => {
    if (cartItems.length === 0) return;
    const order = await createCustomerOrder({
      customerName: details.name,
      customerEmail: details.email || undefined,
      phone: details.phone,
      address: details.address,
      landmark: details.landmark,
      items: cartItems,
      paymentMode,
      idempotencyKey,
    });

    createOrder(order);
    clearCart();
    router.push({
      pathname: "/order-success",
      params: { total: order.total.toString() },
    });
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
            Looks like you haven&apos;t added anything yet.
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
        <View
          style={[
            styles.header,
            { paddingHorizontal: layout.horizontalPadding },
          ]}
        >
          <Text style={styles.title}>My Cart</Text>

          <Text style={styles.itemCount}>
            {cartCount} item
            {cartCount > 1 ? "s" : ""}
          </Text>
        </View>

        {/* Cart Items */}
        <View
          style={[
            styles.itemsContainer,
            { paddingHorizontal: layout.horizontalPadding },
          ]}
        >
          {cartItems.map((item) => (
            <View
              key={item.configurationKey ?? item.id}
              style={styles.cartItem}
            >
              
              <View
                style={[
                  styles.imageContainer,
                  {
                    width: layout.cardImageSize,
                    height: layout.cardImageSize,
                  },
                ]}
              >
                {renderCartImage(item.image)}
              </View>

              <View style={styles.itemDetails}>
                <Text style={styles.itemName}>
                  {item.name}
                </Text>

                <Text style={styles.itemPrice}>
                  ₹{item.price}
                </Text>
                <TextInput
                  accessibilityLabel={`Special cooking notes for ${item.name}`}
                  style={styles.notesInput}
                  placeholder="Special cooking notes"
                  placeholderTextColor={ThemeTokens.textMuted}
                  value={item.notes ?? ""}
                  maxLength={200}
                  onChangeText={(notes) =>
                    updateNotes(item.configurationKey ?? item.id, notes)
                  }
                />

                {/* Quantity */}
                <View style={styles.quantityContainer}>
                  <TouchableOpacity
                    style={styles.quantityButton}
                    onPress={() =>
                      decreaseQuantity(item.configurationKey ?? item.id)
                    }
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
                      increaseQuantity(item.configurationKey ?? item.id)
                    }
                  >
                    <Text style={styles.quantityButtonText}>
                      +
                    </Text>
                  </TouchableOpacity>
                </View>
                <TouchableOpacity
                  accessibilityRole="button"
                  accessibilityLabel={`Remove ${item.name} from cart`}
                  style={styles.removeButton}
                  onPress={() =>
                    removeFromCart(item.configurationKey ?? item.id)
                  }
                >
                  <Text style={styles.removeButtonText}>Remove</Text>
                </TouchableOpacity>
              </View>

              <Text style={styles.totalPrice}>
                ₹{item.price * item.quantity}
              </Text>
            </View>
          ))}
        </View>
        {syncError && (
          <View style={styles.syncErrorContainer}>
            <Text style={styles.syncErrorText}>{syncError}</Text>
            <TouchableOpacity
              accessibilityRole="button"
              style={styles.retryButton}
              onPress={retrySync}
            >
              <Text style={styles.retryButtonText}>Retry sync</Text>
            </TouchableOpacity>
          </View>
        )}
        {syncing && (
          <Text style={styles.syncingText}>Saving cart session...</Text>
        )}

        {/* Bill Details */}
        <View
          style={[
            styles.billContainer,
            { marginHorizontal: layout.horizontalPadding },
          ]}
        >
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
          style={styles.checkoutButton}
          onPress={() => setCheckoutVisible(true)}
        >
          <Text style={styles.checkoutText}>
            {`Place Order ₹${total}`}
          </Text>
        </TouchableOpacity>
      </View>
      {checkoutVisible && (
        <CheckoutModal
          visible
          initialName={customer?.name ?? ""}
          initialPhone={customer?.phone ?? ""}
          initialEmail={customer?.email ?? ""}
          initialAddress={customer?.address ?? ""}
          cartItems={cartItems}
          subtotal={subtotal}
          deliveryFee={deliveryFee}
          total={total}
          onClose={() => setCheckoutVisible(false)}
          onConfirm={handleConfirm}
        />
      )}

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
  notesInput: {
    minHeight: 38,
    marginTop: 8,
    paddingHorizontal: 10,
    paddingVertical: 8,
    borderRadius: Radius.sm,
    borderWidth: 1,
    borderColor: ThemeTokens.border,
    backgroundColor: ThemeTokens.background,
    color: ThemeTokens.text,
    fontSize: 12,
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
  removeButton: {
    alignSelf: "flex-start",
    marginTop: 8,
  },
  removeButtonText: {
    color: ThemeTokens.primary,
    fontSize: 12,
    fontWeight: "700",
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
  syncErrorContainer: {
    marginHorizontal: 20,
    marginTop: 12,
    padding: 12,
    borderRadius: Radius.md,
    backgroundColor: ThemeTokens.primarySoft,
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
  },
  syncErrorText: {
    flex: 1,
    color: ThemeTokens.text,
    fontSize: 12,
  },
  retryButton: {
    paddingHorizontal: 10,
    paddingVertical: 7,
    borderRadius: Radius.sm,
    backgroundColor: ThemeTokens.primary,
  },
  retryButtonText: {
    color: ThemeTokens.onPrimary,
    fontSize: 12,
    fontWeight: "700",
  },
  syncingText: {
    marginHorizontal: 20,
    marginTop: 8,
    color: ThemeTokens.textMuted,
    fontSize: 12,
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