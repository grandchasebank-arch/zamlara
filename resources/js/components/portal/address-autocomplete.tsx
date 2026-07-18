import { Input } from '@/components/ui/input';
import {
    GeoapifyContext,
    GeoapifyGeocoderAutocomplete,
} from '@geoapify/react-geocoder-autocomplete';
import '@geoapify/geocoder-autocomplete/styles/minimal.css';

type AddressAutocompleteProps = {
    id?: string;
    value: string;
    onChange: (value: string) => void;
    disabled?: boolean;
};

export function AddressAutocomplete({ id, value, onChange, disabled }: AddressAutocompleteProps) {
    const apiKey = import.meta.env.VITE_GEOAPIFY_API_KEY as string | undefined;

    if (!apiKey || disabled) {
        return (
            <Input
                id={id}
                value={value}
                disabled={disabled}
                onChange={(e) => onChange(e.target.value)}
                placeholder="Location / address"
            />
        );
    }

    return (
        <div id={id} className="geoapify-autocomplete min-w-0 w-full">
            <GeoapifyContext apiKey={apiKey}>
                <GeoapifyGeocoderAutocomplete
                    placeholder="Start typing an address..."
                    value={value}
                    placeSelect={(place) => {
                        const formatted =
                            (place as { properties?: { formatted?: string } } | null)?.properties?.formatted ?? '';
                        onChange(formatted);
                    }}
                    onUserInput={(text) => onChange(text)}
                />
            </GeoapifyContext>
        </div>
    );
}
