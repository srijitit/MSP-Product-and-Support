import { useEffect, useState } from "react";
import {
  Animated,
  StyleProp,
  StyleSheet,
  View,
  ViewStyle,
} from "react-native";
import { Radius, ThemeTokens } from "../constants/theme";

type SkeletonBlockProps = {
  style?: StyleProp<ViewStyle>;
};

export function SkeletonBlock({ style }: SkeletonBlockProps) {
  const [opacity] = useState(() => new Animated.Value(0.35));

  useEffect(() => {
    const animation = Animated.loop(
      Animated.sequence([
        Animated.timing(opacity, {
          toValue: 1,
          duration: 700,
          useNativeDriver: true,
        }),
        Animated.timing(opacity, {
          toValue: 0.35,
          duration: 700,
          useNativeDriver: true,
        }),
      ])
    );

    animation.start();
    return () => animation.stop();
  }, [opacity]);

  return (
    <Animated.View
      style={[styles.block, style, { opacity }]}
    />
  );
}

export function MenuSkeleton() {
  return (
    <View accessibilityLabel="Loading menu" style={styles.menu}>
      {[0, 1, 2].map((item) => (
        <View key={item} style={styles.card}>
          <SkeletonBlock style={styles.image} />
          <View style={styles.details}>
            <SkeletonBlock style={styles.title} />
            <SkeletonBlock style={styles.line} />
            <SkeletonBlock style={styles.shortLine} />
            <SkeletonBlock style={styles.price} />
          </View>
        </View>
      ))}
    </View>
  );
}

const styles = StyleSheet.create({
  block: {
    backgroundColor: ThemeTokens.border,
    borderRadius: Radius.sm,
  },
  menu: {
    gap: 12,
  },
  card: {
    minHeight: 142,
    borderRadius: Radius.lg,
    borderWidth: 1,
    borderColor: ThemeTokens.border,
    backgroundColor: ThemeTokens.surface,
    padding: 12,
    flexDirection: "row",
  },
  image: {
    width: 118,
    height: 118,
  },
  details: {
    flex: 1,
    paddingLeft: 12,
  },
  title: {
    width: "72%",
    height: 18,
    marginTop: 4,
  },
  line: {
    width: "92%",
    height: 12,
    marginTop: 12,
  },
  shortLine: {
    width: "62%",
    height: 12,
    marginTop: 8,
  },
  price: {
    width: 64,
    height: 20,
    marginTop: "auto",
  },
});
