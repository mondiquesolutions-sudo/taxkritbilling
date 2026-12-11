import { initializeApp, getApps, getApp } from "firebase/app";
import { getFunctions, httpsCallable } from "firebase/functions";

// Initialize Firebase App (uses window.FIREBASE_CONFIG if provided, or env defaults)
const firebaseConfig = (typeof window !== "undefined" && window.FIREBASE_CONFIG) || {
  apiKey: "AIzaSyDemoKeyForTaxKritErpAsiaSouth1",
  authDomain: "taxkrit-erp.firebaseapp.com",
  projectId: "taxkrit-erp",
  storageBucket: "taxkrit-erp.appspot.com",
  messagingSenderId: "102938475610",
  appId: "1:102938475610:web:abcdef1234567890",
};

const app = getApps().length ? getApp() : initializeApp(firebaseConfig);
const functions = getFunctions(app, "asia-south1");

// 1. Upload a file to AWS S3
async function uploadFileToS3(file) {
  const getS3UploadUrl = httpsCallable(functions, "getS3UploadUrl");
  const { data } = await getS3UploadUrl({
    fileName: file.name,
    contentType: file.type,
  });

  // Upload directly to S3 using the presigned URL
  await fetch(data.uploadUrl, {
    method: "PUT",
    headers: { "Content-Type": file.type },
    body: file,
  });

  console.log("Uploaded to S3:", data.fileUrl);
  return data;
}

// 2. Send OTP via MSG91
async function sendOtp(mobile) {
  const sendMsg91Otp = httpsCallable(functions, "sendMsg91Otp");
  const result = await sendMsg91Otp({ mobile: `91${mobile}` });
  console.log(result.data);
  return result.data;
}

// 3. Verify GSTIN via Sandbox.co.in
async function checkGst(gstin) {
  const verifyGstin = httpsCallable(functions, "verifyGstin");
  const result = await verifyGstin({ gstin });
  console.log("GST Details:", result.data);
  return result.data;
}

// Expose globally for Blade views & Alpine.js components
if (typeof window !== "undefined") {
  window.uploadFileToS3 = uploadFileToS3;
  window.sendOtp = sendOtp;
  window.checkGst = checkGst;
}

export { app, functions, uploadFileToS3, sendOtp, checkGst };
