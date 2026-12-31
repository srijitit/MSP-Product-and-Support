import { z } from "zod";

const passwordSchema = z
  .string()
  .min(8, "Password must be at least 8 characters long.")
  .regex(/[A-Z]/, "Password must contain at least one uppercase letter.")
  .regex(/[a-z]/, "Password must contain at least one lowercase letter.")
  .regex(/[0-9]/, "Password must contain at least one number.")
  .regex(/[^A-Za-z0-9]/, "Password must contain at least one special character.");

const loginPasswordSchema = z.string().min(1, "Password is required.");

const emailSchema = z
  .string()
  .trim()
  .min(1, "Email is required.")
  .email("Please enter a valid email address.");

const phoneSchema = z
  .string()
  .trim()
  .refine(
    (value) =>
      value === "" ||
      /^[6-9]\d{9}$/.test(value.replace(/\D/g, "")),
    "Phone number must be a valid 10-digit Indian mobile number."
  );

export const customerLoginSchema = z.object({
  email: emailSchema,
  password: loginPasswordSchema,
});

export const customerRegistrationSchema = z.object({
  name: z
    .string()
    .trim()
    .min(2, "Name must be at least 2 characters."),
  email: emailSchema,
  phone: phoneSchema,
  address: z
    .string()
    .trim()
    .min(5, "Address must be at least 5 characters."),
  password: passwordSchema,
});

export type ProfileFormValues = {
  name: string;
  email: string;
  phone: string;
  address: string;
  password: string;
};
