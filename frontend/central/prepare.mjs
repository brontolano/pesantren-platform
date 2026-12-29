import { copyFileSync } from "node:fs";

// Keep the ZIP stylesheet shared with the Laravel fallback.
copyFileSync("../../resources/css/template-reference.css", "src/app/template.css");
