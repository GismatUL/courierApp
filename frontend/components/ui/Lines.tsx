import { Fragment } from "react";

/**
 * Text from the admin with its line breaks: `breaks="all"` keeps every break, `breaks="mobile"` only below lg
 * (the desktop frames show such headings on one line).
 */
export function Lines({ text, breaks = "all" }: { text: string; breaks?: "all" | "mobile" }) {
  const parts = text.split("\n");
  return (
    <>
      {parts.map((p, i) => (
        <Fragment key={i}>
          {i > 0 && (breaks === "mobile" ? <><br className="lg:hidden" />{" "}</> : <br />)}
          {p}
        </Fragment>
      ))}
    </>
  );
}
