import Autocomplete from "@mui/material/Autocomplete";
import TextField from "@mui/material/TextField";
import Typography from "@mui/material/Typography";
import type { SxProps, Theme } from "@mui/material/styles";

type ThaiAddressAutocompleteProps = {
  label: string;
  options: string[];
  value: string;
  onChange: (value: string) => void;
  disabled?: boolean;
  required?: boolean;
  error?: boolean;
  helperText?: string;
  sx?: SxProps<Theme>;
  loading?: boolean;
  noOptionsText?: string;
};

export default function ThaiAddressAutocomplete({
  label,
  options,
  value,
  onChange,
  disabled = false,
  required = false,
  error = false,
  helperText = " ",
  sx,
  loading = false,
  noOptionsText = "ไม่พบรายการ",
}: ThaiAddressAutocompleteProps) {
  const selected = value && options.includes(value) ? value : null;

  return (
    <Autocomplete
      disabled={disabled}
      options={options}
      value={selected}
      onChange={(_, newValue) => onChange(newValue ?? "")}
      isOptionEqualToValue={(a, b) => a === b}
      getOptionLabel={(option) => option}
      noOptionsText={loading ? "กำลังโหลด..." : noOptionsText}
      openOnFocus
      autoHighlight
      slotProps={{
        popper: {
          sx: { zIndex: 2500 },
          placement: "bottom-start",
        },
        paper: { sx: { maxHeight: 280 } },
      }}
      fullWidth
      sx={sx}
      renderOption={(props, option) => (
        <li {...props} key={option}>
          <Typography variant="body2" sx={{ color: "text.primary" }}>
            {option}
          </Typography>
        </li>
      )}
      renderInput={(params) => (
        <TextField
          {...params}
          label={label}
          required={required}
          error={error}
          helperText={helperText}
        />
      )}
    />
  );
}
