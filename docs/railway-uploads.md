# Keep Lendly uploads across Railway deploys

Lendly uses a private S3-compatible bucket when `LENDLY_UPLOADS_DRIVER=s3`. Listing and profile images still use their existing Lendly URLs. Payment QR codes, payment proofs, and ID photos use their existing permission checks. Both sets of files keep their saved paths in MySQL. Temporary Livewire uploads and face comparison stay on the application server.

## Before the first deployment with the bucket

1. Preserve the files that still exist on the running **lendly** service under `/app/storage/app/public` and `/app/storage/app/private`. Use an authorized Railway shell or SFTP connection and a secure backup location outside the source repository. Skip temporary uploads under `livewire-tmp` and the face runtime and models. Apply the normal ID photo retention policy to private backups. A code push or a Railway variable deploy can replace the current container and remove its files.
2. Create a **Bucket** named `lendly-uploads` in the same Railway project and environment. Import the saved public and private folders into the corresponding `public/` and `private/` prefixes in the bucket. Preserve their contents and relative names. For example, `storage/app/private/owner-payment-qr/abc.png` becomes `private/owner-payment-qr/abc.png` in the bucket. This preserves existing MySQL references. A file missing from every backup will need to be re-uploaded by its owner.
3. In **lendly** → **Variables**, use these references for the bucket. Follow the endpoint style listed on the bucket's Credentials tab. A new Railway bucket normally uses `false` for `AWS_USE_PATH_STYLE_ENDPOINT`.

   ```dotenv
   LENDLY_UPLOADS_DRIVER=s3
   AWS_BUCKET=${{lendly-uploads.BUCKET}}
   AWS_ENDPOINT=${{lendly-uploads.ENDPOINT}}
   AWS_DEFAULT_REGION=${{lendly-uploads.REGION}}
   AWS_ACCESS_KEY_ID=${{lendly-uploads.ACCESS_KEY_ID}}
   AWS_SECRET_ACCESS_KEY=${{lendly-uploads.SECRET_ACCESS_KEY}}
   AWS_USE_PATH_STYLE_ENDPOINT=false
   ```

4. Deploy the commit that adds bucket support and apply the Railway variables. Keep the bucket private. The credentials belong in Railway's variables. Local development can use the default `LENDLY_UPLOADS_DRIVER=local`.

## Verify H-06 on Railway

1. Save a test listing photo and a test GCash QR. Check that the listing photo loads and an eligible renter can see the QR and payment form. Use synthetic files for test submissions.
2. Redeploy the Lendly web service. Check the same records and URLs again. The files should still load, and a visitor without permission should be denied access to a private payment or ID document.

See the [Railway bucket setup documentation](https://docs.railway.com/storage-buckets) and [plan and usage limits](https://docs.railway.com/storage-buckets/billing).
