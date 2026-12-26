export type ResponsiveLayout = {
  compact: boolean;
  horizontalPadding: number;
  cardImageSize: number;
  contentWidth: number;
};

export const getResponsiveLayout = (
  viewportWidth: number
): ResponsiveLayout => {
  const compact = viewportWidth <= 360;
  const horizontalPadding = compact ? 14 : 20;

  return {
    compact,
    horizontalPadding,
    cardImageSize: compact ? 68 : 75,
    contentWidth: Math.max(0, viewportWidth - horizontalPadding * 2),
  };
};
