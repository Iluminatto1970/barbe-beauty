/** @type {import('next').NextConfig} */
const nextConfig = {
  reactStrictMode: true,
  transpilePackages: ['@barbearia/domain', '@barbearia/import'],
};

export default nextConfig;
