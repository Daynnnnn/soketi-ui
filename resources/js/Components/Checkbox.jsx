export default function Checkbox({ name, value, handleChange }) {
    return (
        <input
            type="checkbox"
            name={name}
            value={value}
            className="rounded-sm border-gray-300 text-indigo-600 shadow-xs focus:ring-indigo-500"
            onChange={(e) => handleChange(e)}
        />
    );
}
