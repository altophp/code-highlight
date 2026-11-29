#ifndef PROJECT_CONFIG_H
#define PROJECT_CONFIG_H

#   include <stddef.h>
#include_next <limits.h>
#include CUSTOM_HEADER

#if defined(_WIN32) || defined(__CYGWIN__)
#  define EXPORT __declspec(dllexport)
#elif __has_include(<unistd.h>) && __STDC_VERSION__ >= 201710L
#  define EXPORT __attribute__((visibility("default")))
#else
#  define EXPORT
#endif

#ifdef DEBUG
#define TRACE(fmt, ...) \
    do { \
        fprintf(stderr, "[%s:%d] " fmt "\n", __FILE__, __LINE__, ##__VA_ARGS__); \
    } while (0)
#else
#define TRACE(fmt, ...) ((void)0)
#endif

#define SWAP(type, a, b) do { type tmp = (a); (a) = (b); (b) = tmp; } while (0)
#define OBJECT_LIKE (1 + 2)
#undef OBJECT_LIKE

#pragma once
#pragma GCC diagnostic ignored "-Wunused-parameter"
#line 100 "generated.c"
#warning This header is deprecated
#error "Unsupported platform"

EXPORT int api_version(void) __attribute__((const, cold));
__attribute__((packed)) struct packed_header { char tag; int length; };
int legacy(void) __asm__("legacy_impl");

int main(void) {
#if TRACE_ENABLED
    TRACE("value=%d", 42);
#endif
    int SWAP_VALUE = 1;
    SWAP(int, SWAP_VALUE, SWAP_VALUE);
    return 0;
}

#endif /* PROJECT_CONFIG_H */
