declare module "@react-native/assets-registry/registry" {
  export type PackagerAsset = {
    fileSystemLocation: string;
    httpServerLocation: string;
    width?: number;
    height?: number;
    scales: number[];
    hash: string;
    name: string;
    type: string;
  };

  export function getAssetByID(id: number): PackagerAsset | undefined;
}
