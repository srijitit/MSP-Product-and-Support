const indianE164Pattern = /^\+91[6-9]\d{9}$/;
const displayPhonePattern = /^\+91(?:[ -]?[6-9])(?:[ -]?\d){9}$/;

export type SupportTelUri = `tel:${string}`;

export const sanitizeIndianPhone = (value: string): string | null => {
  const phone = value.trim();
  return indianE164Pattern.test(phone) ? phone : null;
};

export const sanitizeDisplayPhone = (
  value: string,
  supportPhone: string
): string => {
  const displayPhone = value.trim();
  if (!displayPhonePattern.test(displayPhone)) return supportPhone;

  const canonical = `+${displayPhone.replace(/\D/g, "")}`;
  return canonical === supportPhone ? displayPhone : supportPhone;
};

export const buildSupportTelUri = (value: string): SupportTelUri | null => {
  const phone = sanitizeIndianPhone(value);
  return phone ? `tel:${phone}` : null;
};
