import { z } from "zod";

export const checkoutSchema = z.object({
  name: z
    .string()
    .trim()
    .min(2, "Enter your full name.")
    .max(80, "Name must be 80 characters or fewer."),
  phone: z
    .string()
    .trim()
    .transform((value) => value.replace(/\D/g, ""))
    .refine(
      (value) => /^[6-9]\d{9}$/.test(value),
      "Enter a valid 10-digit Indian mobile number."
    ),
  email: z
    .string()
    .trim()
    .max(254, "Email must be 254 characters or fewer.")
    .refine(
      (value) => value === "" || z.email().safeParse(value).success,
      "Enter a valid email address."
    ),
  address: z
    .string()
    .trim()
    .min(5, "Enter your complete delivery address.")
    .max(240, "Address must be 240 characters or fewer."),
  landmark: z
    .string()
    .trim()
    .max(100, "Landmark must be 100 characters or fewer.")
    .optional(),
});

export type CheckoutDetails = z.infer<typeof checkoutSchema>;

export type CheckoutFormValues = {
  name: string;
  phone: string;
  email: string;
  address: string;
  landmark: string;
};
