const { onCall, HttpsError } = require("firebase-functions/v2/https");
const { S3Client, PutObjectCommand } = require("@aws-sdk/client-s3");
const { getSignedUrl } = require("@aws-sdk/s3-request-presigner");

const REGION = "asia-south1";

// 1. Generate AWS S3 Presigned Upload URL ("getS3UploadUrl")
exports.getS3UploadUrl = onCall({ region: REGION, cors: true }, async (request) => {
  const { fileName, contentType } = request.data || {};
  if (!fileName || !contentType) {
    throw new HttpsError("invalid-argument", "fileName and contentType are required.");
  }

  const bucket = process.env.AWS_S3_BUCKET || "taxkrit-erp-assets";
  const awsRegion = process.env.AWS_REGION || "ap-south-1";
  const key = `uploads/${Date.now()}-${fileName.replace(/[^a-zA-Z0-9._-]/g, "_")}`;

  const s3 = new S3Client({
    region: awsRegion,
    credentials: {
      accessKeyId: process.env.AWS_ACCESS_KEY_ID || "",
      secretAccessKey: process.env.AWS_SECRET_ACCESS_KEY || "",
    },
  });

  const command = new PutObjectCommand({
    Bucket: bucket,
    Key: key,
    ContentType: contentType,
  });

  const uploadUrl = await getSignedUrl(s3, command, { expiresIn: 300 });
  const fileUrl = `https://${bucket}.s3.${awsRegion}.amazonaws.com/${key}`;

  return { uploadUrl, fileUrl, key };
});

// 2. Send OTP via MSG91 ("sendMsg91Otp")
exports.sendMsg91Otp = onCall({ region: REGION, cors: true }, async (request) => {
  const { mobile } = request.data || {};
  if (!mobile) {
    throw new HttpsError("invalid-argument", "mobile is required.");
  }

  const authKey = process.env.MSG91_AUTH_KEY || "";
  const templateId = process.env.MSG91_OTP_TEMPLATE_ID || "";

  const res = await fetch(
    `https://control.msg91.com/api/v5/otp?template_id=${encodeURIComponent(templateId)}&mobile=${encodeURIComponent(mobile)}`,
    {
      method: "POST",
      headers: {
        authkey: authKey,
        "Content-Type": "application/json",
      },
    }
  );

  const data = await res.json();
  return data;
});

// 3. Verify GSTIN via Sandbox.co.in ("verifyGstin")
exports.verifyGstin = onCall({ region: REGION, cors: true }, async (request) => {
  const { gstin } = request.data || {};
  if (!gstin || String(gstin).trim().length !== 15) {
    throw new HttpsError("invalid-argument", "Valid 15-character gstin is required.");
  }

  const cleanGstin = String(gstin).trim().toUpperCase();
  const apiKey = process.env.SANDBOX_API_KEY || "";
  const apiToken = process.env.SANDBOX_ACCESS_TOKEN || "";

  const res = await fetch(
    `https://api.sandbox.co.in/gst/compliance/public/gstin/search`,
    {
      method: "POST",
      headers: {
        Authorization: apiToken,
        "x-api-key": apiKey,
        "x-api-version": "1.0.0",
        "Content-Type": "application/json",
      },
      body: JSON.stringify({ gstin: cleanGstin }),
    }
  );

  const data = await res.json();
  return data;
});
