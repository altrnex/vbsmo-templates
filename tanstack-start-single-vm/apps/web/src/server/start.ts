import { resolve } from "node:path";
import { migrateDatabase } from "./migrate.ts";

await migrateDatabase();
await import(resolve(process.argv[2]));
