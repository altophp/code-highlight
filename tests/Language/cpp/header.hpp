#pragma once

#include <cstddef>
#include <string_view>

namespace util {

/// Fixed-size ring buffer.
template <typename T, std::size_t Capacity>
class RingBuffer {
public:
    using value_type = T;
    using size_type = std::size_t;

    constexpr RingBuffer() noexcept = default;

    [[nodiscard]] constexpr bool empty() const noexcept { return size_ == 0; }
    [[nodiscard]] constexpr size_type size() const noexcept { return size_; }

    void push(const value_type &value);
    value_type pop();

    friend bool operator==(const RingBuffer &, const RingBuffer &) = default;

private:
    T data_[Capacity]{};
    size_type head_ = 0;
    size_type size_ = 0;
};

template <typename T, std::size_t Capacity>
void RingBuffer<T, Capacity>::push(const value_type &value) {
    data_[(head_ + size_) % Capacity] = value;
    size_ = size_ < Capacity ? size_ + 1 : size_;
}

inline std::string_view trim(std::string_view text) {
    while (!text.empty() && text.front() == ' ') {
        text.remove_prefix(1);
    }
    return text;
}

} // namespace util
