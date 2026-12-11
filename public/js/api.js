// Direct TaxKrit Laravel API Client (Sandbox.co.in GSTIN verification & backend endpoints)
async function checkGst(gstin) {
  const cleanGstin = String(gstin || "").trim().toUpperCase();
  const response = await fetch(`/api/gst/lookup?gstin=${encodeURIComponent(cleanGstin)}`, {
    headers: { Accept: "application/json" },
  });
  const data = await response.json();
  return data;
}

window.checkGst = checkGst;

export { checkGst };
