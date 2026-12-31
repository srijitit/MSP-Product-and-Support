import { spawnSync } from "node:child_process";
import { mkdtemp, readFile, rm, writeFile } from "node:fs/promises";
import { existsSync } from "node:fs";
import { tmpdir } from "node:os";
import { extname, join, resolve } from "node:path";

type CatalogRow = Record<string, unknown>;

const jsonColumns = ["variants", "add_ons", "customizations"];
const booleanColumns = ["gst_applicable", "is_active", "is_available", "is_visible"];
const numberColumns = ["price", "gst_rate", "serving_capacity", "preparation_time"];

const parseCsv = (contents: string): CatalogRow[] => {
  const records: string[][] = [];
  let row: string[] = [];
  let value = "";
  let quoted = false;

  for (let index = 0; index < contents.length; index += 1) {
    const character = contents[index];

    if (quoted) {
      if (character === '"' && contents[index + 1] === '"') {
        value += '"';
        index += 1;
      } else if (character === '"') {
        quoted = false;
      } else {
        value += character;
      }
    } else if (character === '"' && value.length === 0) {
      quoted = true;
    } else if (character === ",") {
      row.push(value);
      value = "";
    } else if (character === "\n" || character === "\r") {
      if (character === "\r" && contents[index + 1] === "\n") index += 1;
      row.push(value);
      records.push(row);
      row = [];
      value = "";
    } else {
      value += character;
    }
  }

  if (quoted) throw new Error("The CSV ends inside a quoted field.");
  if (value.length > 0 || row.length > 0) {
    row.push(value);
    records.push(row);
  }

  const headers = records.shift()?.map((header, index) =>
    (index === 0 ? header.replace(/^\uFEFF/, "") : header).trim()
  );
  if (!headers?.length || headers.some((header) => !header)) {
    throw new Error("The CSV must have non-empty column headers.");
  }
  if (new Set(headers).size !== headers.length) {
    throw new Error("The CSV contains duplicate column headers.");
  }

  return records
    .filter((record) => record.some((cell) => cell.trim() !== ""))
    .map((record, index) => {
      if (record.length !== headers.length) {
        throw new Error(`CSV row ${index + 2} has a different number of columns than the header.`);
      }

      return Object.fromEntries(headers.map((header, column) => [header, record[column].trim()]));
    });
};

const normalizeCatalog = (value: unknown): CatalogRow[] => {
  const rows =
    Array.isArray(value)
      ? value
      : value && typeof value === "object" && Array.isArray((value as { items?: unknown }).items)
        ? (value as { items: unknown[] }).items
        : null;

  if (!rows || rows.some((row) => !row || typeof row !== "object" || Array.isArray(row))) {
    throw new Error("The JSON catalog must be an array of menu item objects (or an { items: [...] } object).");
  }

  return rows.map((source, index) => {
    const row = { ...(source as CatalogRow) };
    if (!row.category && row.category_name) row.category = row.category_name;

    for (const column of jsonColumns) {
      const cell = row[column];
      if (cell === undefined || cell === null || cell === "") {
        row[column] = [];
      } else if (typeof cell === "string") {
        try {
          row[column] = JSON.parse(cell);
        } catch {
          throw new Error(`Row ${index + 1} has invalid JSON in the ${column} field.`);
        }
      }
    }

    for (const column of booleanColumns) {
      const cell = row[column];
      if (typeof cell === "string" && cell.trim() !== "") {
        const normalized = cell.trim().toLowerCase();
        if (["true", "1", "yes", "on"].includes(normalized)) row[column] = true;
        else if (["false", "0", "no", "off"].includes(normalized)) row[column] = false;
      }
    }

    for (const column of numberColumns) {
      const cell = row[column];
      if (typeof cell === "string" && cell.trim() !== "") {
        const parsed = Number(cell);
        if (Number.isFinite(parsed)) row[column] = parsed;
      }
    }

    return row;
  });
};

const readInputPath = (): string => {
  const args = process.argv.slice(2);
  let input: string | undefined;

  for (let index = 0; index < args.length; index += 1) {
    if (args[index] === "--input") input = args[index + 1];
    else if (args[index].startsWith("--input=")) input = args[index].slice("--input=".length);
  }

  const file = input ?? process.env.MENU_CATALOG_PATH ?? "database/catalog/menu-catalog.json";
  return resolve(file);
};

const main = async (): Promise<void> => {
  const inputPath = readInputPath();
  if (!existsSync(inputPath)) {
    throw new Error(
      `Catalog file not found: ${inputPath}. Set MENU_CATALOG_PATH or pass --input <CSV-or-JSON-file>.`
    );
  }

  const contents = await readFile(inputPath, "utf8");
  const extension = extname(inputPath).toLowerCase();
  const parsed =
    extension === ".json"
      ? JSON.parse(contents)
      : extension === ".csv"
        ? parseCsv(contents)
        : null;
  if (parsed === null) throw new Error("Supported catalog formats are .csv and .json.");

  const catalog = normalizeCatalog(parsed);
  if (catalog.length === 0) throw new Error("The catalog contains no menu items.");

  const temporaryDirectory = await mkdtemp(join(tmpdir(), "msp-menu-seed-"));
  const normalizedPath = join(temporaryDirectory, "catalog.json");

  try {
    await writeFile(normalizedPath, JSON.stringify(catalog), "utf8");
    const php = process.env.PHP_BINARY ??
      (existsSync("C:\\xampp\\php\\php.exe") ? "C:\\xampp\\php\\php.exe" : "php");
    const result = spawnSync(
      php,
      ["artisan", "menu:seed", `--input=${normalizedPath}`],
      { cwd: process.cwd(), stdio: "inherit", env: process.env }
    );

    if (result.error) throw result.error;
    if (result.status !== 0) {
      process.exitCode = result.status ?? 1;
      return;
    }
  } finally {
    await rm(temporaryDirectory, { recursive: true, force: true });
  }
};

main().catch((error: unknown) => {
  console.error(error instanceof Error ? error.message : String(error));
  process.exitCode = 1;
});
